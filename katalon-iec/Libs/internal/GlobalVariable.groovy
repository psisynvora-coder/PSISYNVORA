package internal

import com.kms.katalon.core.configuration.RunConfiguration
import com.kms.katalon.core.main.TestCaseMain


/**
 * This class is generated automatically by Katalon Studio and should not be modified or deleted.
 */
public class GlobalVariable {
     
    /**
     * <p>Profile default : Base URL aplikasi Laravel IEC</p>
     */
    public static Object BASE_URL
     
    /**
     * <p>Profile default : Username siswa uji baru yang dibuat saat eksekusi</p>
     */
    public static Object NEW_STUDENT_USER
     

    static {
        try {
            def selectedVariables = TestCaseMain.getGlobalVariables('default')
			selectedVariables += TestCaseMain.getGlobalVariables(RunConfiguration.getExecutionProfile())
    
            BASE_URL = selectedVariables['BASE_URL']
            NEW_STUDENT_USER = selectedVariables['NEW_STUDENT_USER']
            
        } catch (Exception e) {
            TestCaseMain.logGlobalVariableError(e)
        }
    }
}
