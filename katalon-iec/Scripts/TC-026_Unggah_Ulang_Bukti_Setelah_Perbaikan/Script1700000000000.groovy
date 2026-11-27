import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling as FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration as RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper as Helper
import com.kms.katalon.core.mobile.keyword.MobileBuiltInKeywords as Mobile
import com.kms.katalon.core.cucumber.keyword.CucumberBuiltinKeywords as CucumberKW
import com.kms.katalon.core.webservice.keyword.WSBuiltInKeywords as WS
import com.kms.katalon.core.windows.keyword.WindowsBuiltinKeywords as Windows
import com.kms.katalon.core.llm.keyword.LlmKeywords as LLM
import static com.kms.katalon.core.testobject.ObjectRepository.findWindowsObject
import static com.kms.katalon.core.testdata.TestDataFactory.findTestData
import static com.kms.katalon.core.testcase.TestCaseFactory.findTestCase
import static com.kms.katalon.core.checkpoint.CheckpointFactory.findCheckpoint
import com.kms.katalon.core.testcase.TestCase as TestCase
import com.kms.katalon.core.testdata.TestData as TestData
import com.kms.katalon.core.testobject.TestObject as TestObject
import com.kms.katalon.core.checkpoint.Checkpoint as Checkpoint
import org.openqa.selenium.Keys as Keys

WebUI.openBrowser('')

WebUI.navigateToUrl('http://127.0.0.1:8000/')

WebUI.click(findTestObject('Page_Beranda/Page_Beranda  International English Course Parepare/a_Login  Portal'))

WebUI.selectOptionByLabel(findTestObject('Page_Login/select_role'), 'Admin', false)

WebUI.setText(findTestObject('Page_Login/input_username'), 'admin01')

WebUI.setText(findTestObject('Page_Login/input_password'), 'Admin@123')

WebUI.click(findTestObject('Page_Login/btn_masuk'))

WebUI.click(findTestObject('Page_Admin_Verifikasi/btn_verifikasi_pertama'))

WebUI.setText(findTestObject('Page_Admin_Verifikasi/input_catatan_pertama'), 'Foto buram, mohon unggah ulang')

WebUI.click(findTestObject('Page_Admin_Verifikasi/btn_minta_perbaikan_pertama'))

